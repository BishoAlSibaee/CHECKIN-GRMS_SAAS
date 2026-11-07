import { Component, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Mood } from 'src/app/Classes/Mood';
import { Languages } from 'src/app/Languages';
import { Translates } from 'src/app/Translates';
import { ConfermationDialogComponent } from '../confermation-dialog/confermation-dialog.component';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { FirebaseDB } from 'src/app/Classes/FirebaseDB';
import { Condition } from 'src/app/Classes/Condition';
import { Action } from 'src/app/Classes/Action';
import { UserDialogComponent } from 'src/app/user-dialog/user-dialog.component';

@Component({
  selector: 'app-view-mood',
  templateUrl: './view-mood.component.html',
  styleUrls: ['./view-mood.component.css']
})
export class ViewMoodComponent {

  mood:Mood|any
  originalMood:Mood
  translates:Translates
  LANGUAGE:Languages = Languages.en
  confirmationVisible = false
  enableDisableConfirmVisible = false
  editMoodConfirmVisibility = false
  fb:FirebaseDB
  

  constructor
  (
    private dialogRef : MatDialogRef<ViewMoodComponent> ,
    @Inject(MAT_DIALOG_DATA) public data:any,
    private dialog:MatDialog,
    private db:AngularFireDatabase
  ) 
  {
    this.mood = data
    this.originalMood = JSON.parse(JSON.stringify(data));
    this.translates = new Translates()
    this.fb = new FirebaseDB(db,localStorage.getItem("Hotel"))
    console.log(this.mood)
  }

  getMatchType(mood:Mood) 
  {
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

  getTranslation(key: string): string 
  {
    return this.translates.getTranslation(key, this.LANGUAGE);
  }

  getValue(value: any): string {
    if (value == true) {
      return 'On';
    }
    if (value == false) {
      return 'Off';
    }
    return value;
  }

  closeDialog() 
  {
    this.dialogRef.close();
  }

  editMood() 
  {
    this.confirmationVisible = false
    this.enableDisableConfirmVisible = false
    this.editMoodConfirmVisibility = true
  }

  cancelEdit() 
  {
    this.editMoodConfirmVisibility = false
    this.mood = JSON.parse(JSON.stringify(this.originalMood));
  }

  confirmEdit() 
  {
    this.fb.sendMoodForEdit(this.mood)
    this.mood.underOperation = true
    this.closeDialog()
  }

  deleteMood() 
  {
    this.confirmationVisible = true;
    this.enableDisableConfirmVisible = false
    this.editMoodConfirmVisibility = false
  }

  cancelDelete() 
  {
    this.confirmationVisible = false;
  }

  confirmDelete() 
  {
      this.fb.sendMoodForDelete(this.mood)
      this.mood.underOperation = true
      this.closeDialog()
  }

  disableOrEnableMood() 
  {
    this.enableDisableConfirmVisible = true
    this.confirmationVisible = false;
    this.editMoodConfirmVisibility = false
  }

  confirmEnableDisable() 
  {
    if (this.mood.isEnabled) 
    {
      this.fb.sendMoodForDisable(this.mood)
    }
    else 
    {
      this.fb.sendMoodForEnable(this.mood)
    }
    this.mood.underOperation = true
    this.closeDialog()
  }

  cancelEnableDisable() 
  {
    this.enableDisableConfirmVisible = false
  }

  increaseConditionTimeHour(cond:Condition) 
  {
    let time = cond.time
    console.log(time)
    let hour = time.split(":")[0]
    let minute = time.split(":")[1]
    let hourNum = Number(hour)
    hourNum = hourNum + 1
    if (hourNum > 23) 
    {
      hourNum = 0
    }
    let hourText = hourNum+""
    if (hourNum < 10) 
    {
      hourText = '0'+hourText
    }
    time = hourText+":"+minute
    cond.time = time
  }

  decreaseConditionTimeHour(cond:Condition) 
  {
    let time = cond.time
    console.log(time)
    let hour = time.split(":")[0]
    let minute = time.split(":")[1]
    let hourNum = Number(hour)
    hourNum = hourNum - 1
    if (hourNum < 0) 
    {
      hourNum = 23
    }
    let hourText = hourNum+""
    if (hourNum < 10) 
    {
      hourText = '0'+hourText
    }
    time = hourText+":"+minute
    cond.time = time
  }

  increaseConditionTimeMinute(cond:Condition) 
  {
    let time = cond.time
    console.log(time)
    let hour = time.split(":")[0]
    let minute = time.split(":")[1]
    let minNum = Number(minute)
    minNum = minNum + 1
    if (minNum > 59) 
    {
      minNum = 0
    }
    let minText = minNum+""
    if (minNum < 10) 
    {
      minText = '0'+minText
    }
    time = hour+":"+minText
    cond.time = time
  }

  decreaseConditionTimeMinute(cond:Condition) 
  {
    let time = cond.time
    console.log(time)
    let hour = time.split(":")[0]
    let minute = time.split(":")[1]
    let minNum = Number(minute)
    minNum = minNum - 1
    if (minNum < 0) 
    {
      minNum = 59
    }
    let minText = minNum+""
    if (minNum < 10) 
    {
      minText = '0'+minText
    }
    time = hour+":"+minText
    cond.time = time
  }
}
