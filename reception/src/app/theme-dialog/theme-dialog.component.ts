import { DOCUMENT } from '@angular/common';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-theme-dialog',
  templateUrl: './theme-dialog.component.html',
  styleUrls: ['./theme-dialog.component.css']
})
export class ThemeDialogComponent implements OnInit {
  Current:any
  CurrentTheme:any
  NewTheme:any
  Themes:any
  ThemesNames;

  constructor
    (
      private ref: MatDialogRef<ThemeDialogComponent>,
      @Inject(DOCUMENT) private document:any
    ) {
    this.Themes = ["https://bootswatch.com/4/cerulean/bootstrap.css", "https://bootswatch.com/4/lux/bootstrap.css", "https://bootswatch.com/4/pulse/bootstrap.css", "https://bootswatch.com/4/minty/bootstrap.css", "https://bootswatch.com/4/solar/bootstrap.css", "https://bootswatch.com/4/slate/bootstrap.css", "https://bootswatch.com/4/darkly/bootstrap.min.css"]
    this.ThemesNames = ["Cerulean", "Lux", "Pulse", "Minty", "Solar", "Slate", "Darkly"];
  }

  ngOnInit() {
    //this.document.getElementById('theme').setAttribute('href', AppComponent.THEM);
    this.CurrentTheme = this.document.getElementById('theme').getAttribute('href');
    console.log(this.CurrentTheme);
    for (let i = 0; i < this.Themes; i++) {
      if (this.CurrentTheme === this.Themes[i]) {
        this.Current = this.ThemesNames[i];
      }
    }
  }

  closeDialog() {
    this.document.getElementById('theme').setAttribute('href', this.CurrentTheme);
    this.ref.close();
  }

  onThemeSelected($event:Event) {
    this.document.getElementById('theme').setAttribute('href', this.Themes[this.NewTheme]);
    console.log(this.NewTheme);
  }

  setTheme() {
    AppComponent.THEM = this.Themes[this.NewTheme];
    this.ref.close();
  }

}
