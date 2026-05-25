<?php
declare(strict_types=1);
namespace Meta\Conversion\Plugin\Tracker;
use Magento\Checkout\Model\PaymentInformationManagement;
use Meta\Conversion\Helper\MagentoDataHelper;
use Meta\Conversion\Model\CapiTracker;
use Meta\Conversion\Model\Tracker\AddPaymentInfo as AddPaymentInfoTracker;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Quote\Api\Data\AddressInterface;
class AddPaymentInfo
{
    const EVENT_NAME = 'facebook_businessextension_ssapi_add_payment_info';

    /**
     * @var AddPaymentInfoTracker
     */
    private $addPaymentInfoTracker;

    /**
     * @var CartRepositoryInterface
     */
    private $cartRepository;

    /**
     * @var MagentoDataHelper
     */
    private $magentoDataHelper;

    /**
     * @var CapiTracker
     */
    private $capiTracker;

    public function __construct(
        AddPaymentInfoTracker $addPaymentInfoTracker,
        CartRepositoryInterface $cartRepository,
        MagentoDataHelper $magentoDataHelper,
        CapiTracker $capiTracker
    ) {
        $this->addPaymentInfoTracker = $addPaymentInfoTracker;
        $this->cartRepository = $cartRepository;
        $this->magentoDataHelper = $magentoDataHelper;
        $this->capiTracker = $capiTracker;
    }

    public function afterSavePaymentInformation(
        PaymentInformationManagement $paymentInformationManagement,
        bool $result,
        $cartId,
        PaymentInterface $paymentMethod,
        ?AddressInterface $billingAddress = null
    ) {
        if ($result) {
            $payload = $this->addPaymentInfoTracker->getPayload($this->getInitialPayload($cartId));
            $this->capiTracker->execute($payload, self::EVENT_NAME, $this->addPaymentInfoTracker->getEventType(), true);
        }
        return $result;
    }

    /**
     * @param $cartId
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function getInitialPayload($cartId): array
    {
        $quote = $this->cartRepository->getActive($cartId);
        $payload = $this->magentoDataHelper->getCartPayload($quote);
        $payload['content_type'] = 'product';
        return $payload;
    }
}