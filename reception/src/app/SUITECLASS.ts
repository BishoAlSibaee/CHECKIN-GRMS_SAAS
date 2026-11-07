import { AppComponent } from "./app.component"

export class SUITECLASS 
{
    id:number 
    SuiteNumber:number
    Rooms:string
    RoomsId:string
    Hotel:number
    Building:number
    BuildingId:number
    Floor:number
    FloorId:number
    Status:number

    constructor (
        id:number ,
        SuiteNumber:number,
        Rooms:string,
        RoomsId:string,
        Hotel:number,
        Building:number,
        BuildingId:number,
        Floor:number,
        FloorId:number,
        Status:number,
    ) {
        this.id = id
        this.SuiteNumber = SuiteNumber
        this.Building = Building
        this.BuildingId = BuildingId
        this.Floor = Floor
        this.FloorId = FloorId
        this.Hotel = Hotel
        this.Rooms = Rooms
        this.RoomsId = RoomsId
        this.Status = Status
    }

    static async getSuites() {
        let url = AppComponent.apiUrlRoomsManagement + "getSuites"
        let suites = await AppComponent.httpCaler.get<SUITECLASS[]>(url).toPromise()
        return suites
    }
}