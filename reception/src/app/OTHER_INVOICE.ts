export class OTHER_INVOICE {
    id:number
    Room:number
    InvoiceNumber:string
    InvoiceType:string
    Date:string
    Total:number

    constructor(id:number,FacilityId:number,name:string,arabicName:string,photo:string,total:number) {
        this.id = id
        this.Room = FacilityId
        this.InvoiceNumber = name
        this.InvoiceType = arabicName
        this.Date = photo
        this.Total=total
    }


}