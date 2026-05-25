<?php
declare(strict_types=1);
namespace Meta\Conversion\CustomerData;
use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Customer\Model\Session as CustomerSession;
class EventData implements SectionSourceInterface
{
    /**
     * @var CustomerSession
     */
    private $customerSession;

    public function __construct(
        CustomerSession $customerSession
    ) {
        $this->customerSession = $customerSession;
    }

    public function getSectionData()
    {
        return ['eventIds' => $this->customerSession->getMetaEventIds() ?: []];
    }
}