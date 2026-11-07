import { Component, Input } from '@angular/core';
import { Mood } from 'src/app/Classes/Mood';

@Component({
  selector: 'app-mood-unit',
  templateUrl: './mood-unit.component.html',
  styleUrls: ['./mood-unit.component.css']
})
export class MoodUnitComponent {
    @Input() data:any
    
    mood:Mood|any

    constructor() {}

    ngOnInit() {
        this.mood = this.data
    }

    getMatchType(mood:Mood) {
        if (mood != null && mood.matchType != null) {
            if (mood.matchType == 1) {
                return "OR"
            }
            else if (mood.matchType == 2) {
                return "AND"
            }
            else if (mood.matchType == 3) {
                return "EXPR"
            }
            else {
                return "Unknown"
            }
        }
        return "Unknown"
    }

    getMoodBackground() 
    {
        if (this.mood != null && this.mood.underOperation != undefined) {
            if (this.mood.underOperation) 
            {
                return '#747474b4'
            }
            else 
            {
                if (this.mood.isEnabled) 
                {
                    return '#9aecb0a6'
                }
                else
                {
                    return '#ec9a9aa6'
                }
            }
        }
        return '#9aecb0a6'
        
    }

    getMoodFontColor() 
    {
        if (this.mood != null && this.mood.underOperation != undefined) {
            if (this.mood.underOperation) 
            {
                return '#525252'
            }
            else 
            {
                if (this.mood.isEnabled) 
                {
                    return '#008122'
                }
                else
                {
                    return '#a00404'
                }
            }
        }
        return '#008122'
    }
}
