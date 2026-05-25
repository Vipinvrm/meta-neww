<?php
declare(strict_types=1);
namespace Meta\Conversion\Model;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use Magento\Framework\MessageQueue\PublisherInterface;
class CapiTracker
{
    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var CapiEventIdHandler
     */
    private $capiEventIdHandler;

    /**
     * @var JsonSerializer
     */
    private $jsonSerializer;

    /**
     * @var PublisherInterface
     */
    private $publisher;

    /**
     * @param CustomerSession $customerSession
     * @param CapiEventIdHandler $capiEventIdHandler
     * @param JsonSerializer $jsonSerializer
     * @param PublisherInterface $publisher
     */
    public function __construct(
        CustomerSession $customerSession,
        CapiEventIdHandler $capiEventIdHandler,
        JsonSerializer $jsonSerializer,
        PublisherInterface $publisher
    ) {
        $this->customerSession = $customerSession;
        $this->capiEventIdHandler = $capiEventIdHandler;
        $this->jsonSerializer = $jsonSerializer;
        $this->publisher = $publisher;
    }

    public function execute(array $payload, string $eventName, string $eventType, bool $useSessionForEventIds = false): void
    {
        if (isset($payload)) {
            $eventId = $this->generateEventId($eventName, $useSessionForEventIds);
            $payload['event_id'] = $eventId;
            $payload['event_type'] = $eventType;
            $payload['request_uri'] = $this->getRequestUri();
            $payload['user_agent'] = $this->getHttpUserAgent();
            $payload['fbp'] = $this->getFbp();
            $payload['fbc'] = $this->getFbc();
            $this->publisher->publish('send.conversion.event.to.meta', $this->jsonSerializer->serialize($payload));
        }
    }

    private function getRequestUri(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '';
    }

    private function getHttpUserAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    private function getFbp(): string
    {
        return $_COOKIE['_fbp'] ?? '';
    }

    private function getFbc(): string
    {
        return $_COOKIE['_fbc'] ?? '';
    }

    private function generateEventId($eventName, $useSessionForEventIds): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        $eventId = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        $this->saveEventId($eventName, $eventId, $useSessionForEventIds);
        return $eventId;
    }

    private function saveEventId($eventName, $eventId, $useSessionForEventIds): void
    {
        if ($useSessionForEventIds) {
            $eventData = [];
            $eventData[$eventName] = $eventId;
            $this->customerSession->setMetaEventIds($eventData);
        } else {
            $this->capiEventIdHandler->setMetaEventId($eventName, $eventId);
        }
    }
}