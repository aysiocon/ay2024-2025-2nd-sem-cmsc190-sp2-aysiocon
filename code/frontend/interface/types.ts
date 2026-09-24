import type { IncidentViolationType, ViolationClassification } from "./enums";


export interface VehicleLogsInterface {
    id: string;
    timestamp: string;
    license_plate_number: string;
    vehicle: {
        vehicle_color: string;
        vehicle_class: string;
        vehicle_make_model: string;
        with_UP_sticker: boolean;
    };
}


export interface ViolationLogsInterface {
    id: string;
    license_plate_number: string;
    classification: ViolationClassification;
    is_resolved: boolean;
    date_identified: string;
}

