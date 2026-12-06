import rumah from "@/data/rumah.json";
import { GetAllPropertyResponse, GetPropertyByIdResponse, Property } from "../types/property";

// Static data, no backend. Edit data/rumah.json to change the listings.
const properties = rumah as Property[];

export interface PropertyFilterParams {
    page?: number;
    limit?: number;
    sale_type?: string;          // 'jual' | 'sewa'
    property_type_id?: number;
    province?: string;
    regency?: string;
    district?: string;
    min_price?: number;
    max_price?: number;
    min_building_area?: number;
    max_building_area?: number;
    min_land_area?: number;
    max_land_area?: number;
    certificate?: string;
    keyword?: string;            // search by title/address
    sort?: string;               // 'newest' | 'price_asc' | 'price_desc'
}

const inRange = (v: number, min?: number, max?: number) =>
    (min === undefined || v >= min) && (max === undefined || v <= max);

function filterProperties(p: Omit<PropertyFilterParams, "page" | "limit">): Property[] {
    const kw = p.keyword?.trim().toLowerCase();
    const result = properties.filter((x) =>
        (!kw || [x.title, x.address, x.district, x.regency, x.province].some((s) => s?.toLowerCase().includes(kw))) &&
        (!p.sale_type || x.sale_type === p.sale_type) &&
        (!p.property_type_id || x.property_type_id === p.property_type_id) &&
        (!p.province || x.province === p.province) &&
        (!p.regency || x.regency === p.regency) &&
        (!p.district || x.district === p.district) &&
        (!p.certificate || x.certificate === p.certificate) &&
        inRange(x.price, p.min_price, p.max_price) &&
        inRange(x.building_area, p.min_building_area, p.max_building_area) &&
        inRange(x.land_area, p.min_land_area, p.max_land_area)
    );
    if (p.sort === "price_asc") return result.sort((a, b) => a.price - b.price);
    if (p.sort === "price_desc") return result.sort((a, b) => b.price - a.price);
    return result.sort((a, b) => b.created_at.localeCompare(a.created_at));
}

export async function getAllProperties(params: PropertyFilterParams = {}): Promise<GetAllPropertyResponse> {
    const { page = 1, limit = 12, ...rest } = params;
    const all = filterProperties(rest);
    return {
        success: true,
        message: "ok",
        data: all.slice((page - 1) * limit, page * limit),
        meta: { current_page: page, limit, total: all.length },
    };
}

export async function getPropertiesCount(params: Omit<PropertyFilterParams, "page" | "limit"> = {}): Promise<number> {
    return filterProperties(params).length;
}

export async function getPropertyById(id: string | number): Promise<GetPropertyByIdResponse> {
    const property = properties.find((x) => x.id === Number(id));
    return property
        ? { success: true, message: "ok", data: { property } }
        : { success: false, message: "Property not found", data: { property: undefined as unknown as Property } };
}

export async function getPropertyImagesUser(propertyId: number) {
    const urls = properties.find((x) => x.id === propertyId)?.images ?? [];
    return { data: urls.map((url, i) => ({ id: i + 1, property_id: propertyId, url })) };
}
