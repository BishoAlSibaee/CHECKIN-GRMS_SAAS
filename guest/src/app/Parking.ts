export class Parking {
    id: number
    building_id: number
    number: string
    capacity: number
    buildingNumber: number = 0


    constructor(id: number, building_id: number, number: string, capacity: number) {
        this.id = id
        this.building_id = building_id
        this.number = number
        this.capacity = capacity
    }
}