export class DeviceDPValueData 
{
    max:number
    min:number
    step:number
    unit:string

    constructor(max:number,min:number,step:number,unit:string) 
    {
        this.max = max
        this.min = min
        this.step = step
        this.unit = unit
    }
}