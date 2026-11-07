export class Action 
{
    number:number
    deviceId:string
    dp:string
    value:string
    deviceName:string|null

    constructor(number:number, deviceId:string, dp:string, value:string, deviceName:string|null)
    {
        this.number = number
        this.deviceId = deviceId
        this.dp = dp
        this.value = value
        this.deviceName = deviceName
    }

}