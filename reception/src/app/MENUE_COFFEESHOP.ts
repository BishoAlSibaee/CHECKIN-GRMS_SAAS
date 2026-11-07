export class MENUE_COFFEESHOP {
    id:number
    FacilityId:number
    Name:string
    arabicName:string
    photo:string

    constructor(id:number,FacilityId:number,name:string,arabicName:string,photo:string) {
        this.id = id
        this.FacilityId = FacilityId
        this.Name = name
        this.arabicName = arabicName
        this.photo = photo
    }


}