import { AppComponent } from "./app.component"

export class FLOOR {
    id:number
    building_id:number
    floorNumber:number
    rooms:number
    isCollapse = false

    constructor(id:number,building_id:number,floorNumber:number,rooms:number) {
        this.id = id
        this.building_id = building_id
        this.floorNumber = floorNumber
        this.rooms = rooms
    }

    static async getAllFloors () {
        let url = AppComponent.apiUrlRoomsManagement + "getfloors"
        let floors = await AppComponent.httpCaler.get<FLOOR[]>(url).toPromise()
        return floors
    }

}