export class CLIENT {
    id:number
    Hotel:number
    FirstName:string
    LastName:string
    Mobile:string
    Email:string
    IdType:string
    IdNumber:string

    constructor(
        id:number,
        Hotel:number,
        FirstName:string,
        LastName:string,
        Mobile:string,
        Email:string,
        IdType:string,
        IdNumber:string,
    ){
        this.id = id 
        this.Email =Email
        this.FirstName = FirstName
        this.Hotel = Hotel
        this.IdNumber = IdNumber
        this.IdType = IdType
        this.LastName = LastName
        this.Mobile = Mobile
    }
}