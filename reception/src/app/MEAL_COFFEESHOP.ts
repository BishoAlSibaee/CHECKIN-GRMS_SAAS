export class MEAL_COFFEESHOP {
    id:number
    facility_id:number
    coffeeshopmenue_id:number
    Menu:string
    Name:string
    Desc:string
    Price:number
    Discount:number
    photo:string

    constructor(id:number,FacilityId:number,name:string,menu:string,photo:string,desc:string,price:number,descount:number,restaurantmenue_id:number) {
        this.id = id
        this.facility_id = FacilityId
        this.Name = name
        this.photo = photo
        this.Menu = menu
        this.Desc =  desc
        this.Price = price
        this.Discount = descount
        this.coffeeshopmenue_id = restaurantmenue_id
    }


}