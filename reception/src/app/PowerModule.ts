import { AngularFireObject } from "@angular/fire/compat/database";

export class PowerModule {
    power:any

    constructor(power:number) {
        this.power = power 
    }

    powerOff(reference:AngularFireObject<any>) {
        reference.set(3)
        reference.set(0).then(()=>{
            this.power = 0
        },(error)=>{
            console.log(error)
        })
        
    }

    powerOn(reference:AngularFireObject<any>) {
        reference.set(3)
        reference.set(2).then(()=>{
            this.power = 2
        },(error)=>{
            console.log(error)
        })
    }

    powerByCard(reference:AngularFireObject<any>) {
        reference.set(3)
        reference.set(1).then(()=>{
            this.power = 1
        },(error)=>{
            console.log(error)
        })
    }
}