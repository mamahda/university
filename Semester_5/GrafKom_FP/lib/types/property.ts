export interface Property {
    id: number;
    title: string;
    description: string;
    price: number;
    status: number;
    province: string;
    regency: string;
    district: string;
    address: string;
    building_area: number;
    land_area: number;
    electricity: number;
    water_source: number;
    bedrooms: number;
    bathrooms: number;
    floors: number;
    garage: number;
    carport: number;
    certificate: string;
    year_constructed: number;
    sale_type: string;
    created_at: string;
    cover_image_url: string;
    property_type_id: number;
    user_id: number;
    latitude: number;
    longitude: number;
    images?: string[]; // gallery URLs; cover_image_url is used when empty
}

export interface GetAllPropertyResponse {
    success: boolean;
    message: string;
    data: Property[];
    meta?: {
        current_page: number;
        limit: number;
        total?: number;
    };
}

export interface GetPropertyByIdResponse {
    success: boolean;
    message: string;
    data: {
        property: Property;
    };
}
