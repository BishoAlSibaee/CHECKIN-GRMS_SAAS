export class MEAL {
    id:number
    facility_id:number
    restaurantmenue_id:number
    menu:string
    name:string
    desc:string
    price:number
    descount:number
    photo:string

    constructor(id:number,FacilityId:number,name:string,menu:string,photo:string,desc:string,price:number,descount:number,restaurantmenue_id:number) {
        this.id = id
        this.facility_id = FacilityId
        this.name = name
        this.photo = photo
        this.menu = menu
        this.desc =  desc
        this.price = price
        this.descount = descount
        this.restaurantmenue_id = restaurantmenue_id
    }


}