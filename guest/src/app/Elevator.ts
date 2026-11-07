export class Elevator {
    id: number
    building_id: number
    number: string
    buildingName: string
    buildingNumber: string


    constructor(id: number, building_id: number, number: string, buildingName: string, buildingNumber: string) {
        this.id = id
        this.building_id = building_id
        this.number = number
        this.buildingName = buildingName
        this.buildingNumber = buildingNumber
    }
}