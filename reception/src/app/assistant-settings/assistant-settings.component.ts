import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';

// The assistant of the guest app (docs/guest-assistant.md in the server): on or off, the information of the hotel it answers from, the daily limit and the use.
@Component({
  selector: 'app-assistant-settings',
  templateUrl: './assistant-settings.component.html',
  styleUrls: ['./assistant-settings.component.css']
})
export class AssistantSettingsComponent implements OnInit {

  DarkColor: string
  active = false
  info = ''
  dailyLimit = 40
  configured = true
  usage: { date: string, messages: number, input_tokens: number, output_tokens: number, cached_tokens: number }[] = []
  message = ''
  error = ''
  busy = false
  loaded = false

  constructor(private client: HttpClient, private router: Router) {
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.client.get<any>(AppComponent.apiUrlReservation + 'getAssistantSettings').subscribe({
      next: (r) => {
        if (r.result == 'success') {
          this.active = r.active == 1
          this.info = r.info
          this.dailyLimit = r.daily_limit
          this.configured = r.configured
          this.loaded = true
        } else {
          this.error = r.error
        }
      }, error: () => this.error = 'Could not load the settings'
    })
    this.client.get<any>(AppComponent.apiUrlReservation + 'getAssistantUsage', { params: { days: 30 } }).subscribe({
      next: (r) => { if (r.result == 'success') { this.usage = r.days.reverse() } }, error: () => { }
    })
  }

  totalMessages() { return this.usage.reduce((s, d) => s + d.messages, 0) }
  totalTokens() { return this.usage.reduce((s, d) => s + d.input_tokens + d.output_tokens, 0) }

  save() {
    this.message = this.error = ''
    this.busy = true
    const body = { active: this.active ? 1 : 0, info: this.info, daily_limit: this.dailyLimit }
    this.client.post<any>(AppComponent.apiUrlReservation + 'setAssistantSettings', body).subscribe({
      next: (r) => {
        this.busy = false
        if (r.result == 'success') {
          this.message = 'Saved'
          if (AppComponent.ProjectVariables) { (AppComponent.ProjectVariables as any).AssistantActive = this.active ? 1 : 0 }
        } else {
          this.error = r.error || 'Not saved'
        }
      }, error: (e) => { this.busy = false; this.error = e?.error?.error || 'Not saved' }
    })
  }

  goback() {
    this.router.navigate(['mainPage'])
  }
}
