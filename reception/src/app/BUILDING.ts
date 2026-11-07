import { AppComponent } from "./app.component"

export class BUILDING {
    id:number
    projectId:number
    buildingNo:number
    buildingName:string
    floorsNumber:number

    constructor(id:number,projectId:number,buildingNo:number,buildingName:string,floorsNumber:number) {
        this.id = id
        this.projectId = projectId
        this.buildingNo = buildingNo
        this.buildingName = buildingName
        this.floorsNumber = floorsNumber
    }

    static async getAllBuildings() {
        let url = AppComponent.apiUrlRoomsManagement + "getbuildings"
        let buildings = await AppComponent.httpCaler.get<BUILDING[]>(url).toPromise()
        return buildings
    }

}