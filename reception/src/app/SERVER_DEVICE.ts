export class SERVER_DEVICE {
    id:number
    name:string
    buildingsIds:string
    floorsIds:string
    roomsIds:string
    status:number

    constructor(id:number,name:string,buildingsIds:string,floorsIds:string,roomsIds:string,status:number) {
        this.id = id
        this.name = name
        this.buildingsIds = buildingsIds
        this.floorsIds = floorsIds
        this.roomsIds=roomsIds
        this.status=status
    }

    getStatus() {
        let res = ""
        if (this.status == 0) {
            res = "inactive"
        }
        else if (this.status == 1) {
            res = "active"
        }
        else {
            res = "active"
        }
        return res
    }

}