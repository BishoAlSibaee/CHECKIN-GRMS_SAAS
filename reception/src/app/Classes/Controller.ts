export class Controller 
{
    id:number
    name:string 
    roomsIds:string 
    status:number
    token:string
    working:number

    // false until the device is seen working: a device that never wrote its time is not shown as running
    running :boolean = false
    // the devices of the rooms are connected (the device says it; an old controller without the field counts as connected)
    listenersWorking:boolean = true
    // why the controller device could not start (it writes it into ServerDevices/<name>/lastError and clears it when it starts)
    error:string = ""
    errorTime:number = 0

    public static controllers:Controller[] = []
    public static controllersOld:Controller[] = []

    constructor(id:number,name:string,roomsIds:string,status:number,token:string,working:number)
    {
        this.id = id
        this.name = name
        this.roomsIds = roomsIds
        this.status = status
        this.token = token
        this.working = working
    }


}