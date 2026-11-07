export class RESTAURANT_INVOICE {
    id:number
    Facility:number
    Reservation:number
    room:number
    RorS:number
    roomId:number
    dateTime:string
    total:number
    status:number

    constructor(id:number,Facility:number,Reservation:number,room:number,RorS:number,roomId:number,dateTime:string,total:number,status:number) {
        this.id = id
        this.Facility = Facility
        this.Reservation = Reservation
        this.room = room
        this.RorS = RorS
        this.roomId=roomId
        this.dateTime=dateTime
        this.total=total
        this.status=status
    }


}