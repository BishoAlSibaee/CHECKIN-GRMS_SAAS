import { AngularFireObject } from "@angular/fire/compat/database"


export class Shutter {
    open:number 
    close:number 

    constructor(open:number,close:number) {
        this.close = close
        this.open = open
    }

    openShutter(reference:AngularFireObject<any>) {
        reference.set(4)
        reference.set(1).then(()=>{
            this.open = 1
            this.close = 0
        },(error)=>{
            console.log(error)
        })
    }

    closeShutter(reference:AngularFireObject<any>) {
        reference.set(4)
        reference.set(2).then(()=>{
            this.open = 0
            this.close = 1
        },(error)=>{
            console.log(error)
        })
    }
}