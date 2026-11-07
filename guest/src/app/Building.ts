import { Elevator } from "./Elevator"
import { Parking } from "./Parking"

export class Building {
    id: number
    buildingNo: number
    buildingName: string

    elevators: Elevator[]
    parkings: Parking[]


    constructor(id : number, buildingNo: number, buildingName: string , elevators: Elevator[] , parkings: Parking[] ) {        
        this.id = id
        this.buildingNo = buildingNo 
        this.buildingName = buildingName 
        this.elevators = elevators
        this.parkings = parkings
    }
}