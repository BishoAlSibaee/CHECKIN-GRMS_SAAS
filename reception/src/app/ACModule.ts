import { AngularFireObject } from "@angular/fire/compat/database"

export class ACModule {
    power:any
    temp:any

    powerACOn(reference:AngularFireObject<any>) {
        reference.set(4)
        reference.set(1).then(()=>{
            this.power = 1
        },(error)=>{
            console.log(error)
        })
    }

    powerACOff(reference:AngularFireObject<any>) {
        reference.set(4)
        reference.set(2).then(()=>{
            this.power = 0
        },(error)=>{
            console.log(error)
        })
    }

    tempUp(reference:AngularFireObject<any>) {
        let x = reference.valueChanges().subscribe((data)=>{
            if (data != null) {
                let temperature = parseInt(data)
                if (temperature < 35) {
                    x.unsubscribe()
                    reference.set(++temperature).then(()=>{
                        this.temp = temperature
                    },(error)=>{
                        console.log(error)
                    })
                }
            }
        })
    }

    tempDown(reference:AngularFireObject<any>) {
        let x = reference.valueChanges().subscribe((data)=>{
            if (data != null) {
                let temperature = parseInt(data)
                if (temperature > 5) {
                    x.unsubscribe()
                    reference.set(--temperature).then(()=>{
                        this.temp = temperature
                        x.unsubscribe()
                    },(error)=>{
                        console.log(error)
                    })
                }
            }
        })
    }
}