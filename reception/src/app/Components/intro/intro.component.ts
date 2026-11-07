import { CommonModule, DOCUMENT } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { AppComponent } from '../../app.component';
import { PROJECTVARIABLES } from '../../PROJECTVARIABLES';


@Component({
  selector: 'app-intro',
  templateUrl: './intro.component.html',
  styleUrls: ['./intro.component.css']
})
export class IntroComponent implements OnInit {

  time = new Date();
  timer:any
  DarkColor = AppComponent.DarkColor
  static cl: HttpClient
  static db: any;

  constructor(
    private router: Router,
    private client: HttpClient,
    @Inject(DOCUMENT) private document:any
  ) {
    this.waitseconds();
    this.client.get("")
    IntroComponent.cl = this.client
  }

  ngOnInit() {
    IntroComponent.cl = this.client
    this.timer = setInterval(() => {
      this.time = new Date();
    }, 1000);
  }

  async waitseconds() {
    IntroComponent.cl = this.client
    await IntroComponent.getLogo()
  }

  ngOnDestroy() {
    clearInterval(this.timer);
  }

  static async getLogo() {
    let url = AppComponent.apiUrlRoomsManagement + "getProjectVariables"
    await IntroComponent.cl.get<PROJECTVARIABLES>(url).subscribe(data => {
        AppComponent.ProjectVariables = data
        let x = document.getElementById('LOGO')
        x != null ? x.setAttribute('src', AppComponent.ProjectVariables.Logo) : null
    });
  }

}
