export class LAUNDRY_ITEM {
    id:number
    Facility:number
    Name:string
    Price:number
    icon:string

    constructor(id:number,FacilityId:number,name:string,Price:number,icon:string) {
        this.id = id
        this.Facility = FacilityId
        this.Name = name
        this.Price = Price
        this.icon = icon
    }


}