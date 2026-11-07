import { Component, Inject } from '@angular/core';
import { AppComponent } from '../app.component';
import { Translates } from '../Translates';
import { CardIssuer } from '../Classes/CardIssuer';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';

@Component({
  selector: 'app-select-my-card-issuer',
  templateUrl: './select-my-card-issuer.component.html',
  styleUrls: ['./select-my-card-issuer.component.css']
})
export class SelectMyCardIssuerComponent {


  DarkColor = AppComponent.DarkColor
  translates:Translates
  cardIssuers:CardIssuer[] = []


  constructor
  (
    private ref: MatDialogRef<SelectMyCardIssuerComponent>,
    @Inject(MAT_DIALOG_DATA) public data : any,
  ) 
  { 
    this.translates = new Translates()
    this.cardIssuers = this.data
  }

  closeDialog() 
  {
    this.ref.close()
  }

  getText(key: string): string 
  {
    return this.translates.getTranslation(key, localStorage.getItem("Language") || "en");
  }

  selectIssuer(issuer:CardIssuer) 
  {
    localStorage.setItem('CardIssuer', issuer.name)
    this.ref.close(issuer)
  }
}
