<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\Study;
use App\Service\StudyProcess\BoatTrip\BoatTripsFormCodes;
use App\Service\StudyProcess\BoatTrip\BoatTripsFormPersister;
use App\Service\StudyProcess\Diving\DivingEquipmentGearFormPersister;
use App\Service\StudyProcess\Diving\DivingFormCodes;
use App\Service\StudyProcess\Diving\DivingTankFillingFormPersister;
use App\Service\StudyProcess\Diving\DivingWasteManagementFormPersister;
use App\Service\StudyProcess\Consumption\ConsumptionEnergyFormCodes;
use App\Service\StudyProcess\Consumption\ConsumptionEnergyFormPersister;
use App\Service\StudyProcess\Consumption\ConsumptionWaterFormCodes;
use App\Service\StudyProcess\Consumption\ConsumptionWaterFormPersister;
use App\Service\StudyProcess\Equipment\GeneralEquipmentPeriodFormCodes;
use App\Service\StudyProcess\Equipment\GeneralEquipmentPeriodFormPersister;
use App\Service\StudyProcess\Travel\TravelLegFormCodes;
use App\Service\StudyProcess\Travel\TravelLegFormPersister;
use App\Service\StudyProcess\Waste\WasteManagementFormCodes;
use App\Service\StudyProcess\Waste\WasteManagementFormPersister;
use App\Service\StudyProcess\Waste\WasteWaterManagementFormCodes;
use App\Service\StudyProcess\Waste\WasteWaterManagementFormPersister;
use App\Service\StudyProcess\Product\ProductPeriodFormCodes;
use App\Service\StudyProcess\Product\ProductPeriodFormPersister;
use App\Service\StudyProcess\Tour\TourPeriodFormCodes;
use App\Service\StudyProcess\Tour\TourPeriodFormPersister;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Single entry point for study-process JSON form submits: routes by form code to the correct persister.
 */
final class StudyProcessFormSubmitHandler
{
    public function __construct(
        private readonly TravelLegFormPersister $travelLegFormPersister,
        private readonly WasteManagementFormPersister $wasteManagementFormPersister,
        private readonly WasteWaterManagementFormPersister $wasteWaterManagementFormPersister,
        private readonly ConsumptionEnergyFormPersister $consumptionEnergyFormPersister,
        private readonly ConsumptionWaterFormPersister $consumptionWaterFormPersister,
        private readonly BoatTripsFormPersister $boatTripsFormPersister,
        private readonly DivingWasteManagementFormPersister $divingWasteManagementFormPersister,
        private readonly DivingTankFillingFormPersister $divingTankFillingFormPersister,
        private readonly DivingEquipmentGearFormPersister $divingEquipmentGearFormPersister,
        private readonly GeneralEquipmentPeriodFormPersister $generalEquipmentPeriodFormPersister,
        private readonly ProductPeriodFormPersister $productPeriodFormPersister,
        private readonly TourPeriodFormPersister $tourPeriodFormPersister,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function handle(Study $study, string $formCode, int $serviceQuestionId, array $rows): StudyProcessFormPersistResult
    {
        if ($study->isSubmitted()) {
            throw new BadRequestHttpException('This study has been submitted and cannot be modified.');
        }

        if (TravelLegFormCodes::isTravelLeg($formCode)) {
            return $this->travelLegFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (WasteManagementFormCodes::isWasteManagement($formCode)) {
            return $this->wasteManagementFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (WasteWaterManagementFormCodes::isWasteWaterManagement($formCode)) {
            return $this->wasteWaterManagementFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (ConsumptionEnergyFormCodes::isConsumptionEnergy($formCode)) {
            return $this->consumptionEnergyFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (ConsumptionWaterFormCodes::isConsumptionWater($formCode)) {
            return $this->consumptionWaterFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (BoatTripsFormCodes::isBoatTripsPeriod($formCode)) {
            return $this->boatTripsFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (DivingFormCodes::isWasteManagementPeriod($formCode)) {
            return $this->divingWasteManagementFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (DivingFormCodes::isTankFillingPeriod($formCode)) {
            return $this->divingTankFillingFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (DivingFormCodes::isEquipmentGearPeriod($formCode)) {
            return $this->divingEquipmentGearFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (ProductPeriodFormCodes::isProductPeriod($formCode)) {
            return $this->productPeriodFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (GeneralEquipmentPeriodFormCodes::isGeneralEquipmentPeriod($formCode)) {
            return $this->generalEquipmentPeriodFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }
        if (TourPeriodFormCodes::isTourPeriod($formCode)) {
            return $this->tourPeriodFormPersister->persist($study, $serviceQuestionId, $formCode, $rows);
        }

        throw new BadRequestHttpException('Unsupported formCode');
    }
}
