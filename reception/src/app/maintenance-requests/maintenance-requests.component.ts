import { HttpClient } from '@angular/common/http';
import { Component, OnDestroy, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';

interface HistoryLine {
  kind: string
  by: string
  by_type: string
  from: string | null
  to: string | null
  note: string | null
  at: string
}

interface MaintenanceRequest {
  id: number
  room_number: number | null
  category: string
  priority: string
  description: string
  status: string
  technician: string | null
  created_by: string
  created_at: string
  updated_at: string
  closed_at: string | null
  history?: HistoryLine[]
  photos?: number[]
}

// The maintenance requests of the hotel (docs/maintenance.md): the employee reports a fault to the maintenance team of the platform, follows it, and may cancel
// it while it is open. The state is changed by the maintenance team only (installer app), so here it is read only.
@Component({
  selector: 'app-maintenance-requests',
  templateUrl: './maintenance-requests.component.html',
  styleUrls: ['./maintenance-requests.component.css']
})
export class MaintenanceRequestsComponent implements OnInit, OnDestroy {

  DarkColor: string

  statusTexts: { [key: string]: string } = {
    under_study: 'Under study',
    assigned: 'Technician assigned',
    in_progress: 'In progress',
    needs_parts: 'Needs spare parts',
    done: 'Done',
    cancelled: 'Cancelled',
    reopened: 'Reopened',
  }
  openStates = ['under_study', 'assigned', 'in_progress', 'needs_parts', 'reopened']

  requests: MaintenanceRequest[] = []
  filter = 'open'
  selected: MaintenanceRequest | null = null
  photoUrls: { [id: number]: string } = {}

  // the new request
  form = { category: 'hardware', priority: 'normal', room_number: '', description: '' }
  files: File[] = []
  showForm = false
  message = ''
  error = ''
  busy = false

  private timer: any = null

  constructor(private client: HttpClient, private router: Router) {
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.load()
    // the team works on the requests all day: the list follows them
    this.timer = setInterval(() => this.load(false), 30000)
  }

  ngOnDestroy() {
    if (this.timer) {
      clearInterval(this.timer)
    }
    this.releasePhotos()
  }

  private url(path: string): string {
    return AppComponent.apiBase + '/api/maintenance/' + path
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  statusText(status: string): string {
    return this.statusTexts[status] || status
  }

  isOpen(request: MaintenanceRequest): boolean {
    return this.openStates.indexOf(request.status) >= 0
  }

  load(showError = true) {
    this.client.get<any>(this.url('list?status=' + this.filter)).subscribe({
      next: (answer) => {
        this.requests = answer.requests || []
        if (this.selected) {
          const fresh = this.requests.find(r => r.id === this.selected!.id)
          if (fresh && fresh.updated_at !== this.selected.updated_at) {
            this.open(fresh)
          }
        }
      },
      error: (e) => {
        if (showError) {
          this.error = this.reason(e)
        }
      }
    })
  }

  setFilter(filter: string) {
    this.filter = filter
    this.selected = null
    this.load()
  }

  open(request: MaintenanceRequest) {
    this.client.get<any>(this.url('show/' + request.id)).subscribe({
      next: (answer) => {
        this.releasePhotos()
        this.selected = answer.request
        for (const id of (answer.request.photos || [])) {
          this.client.get(this.url('photo/' + id), { responseType: 'blob' }).subscribe({
            next: (blob) => { this.photoUrls[id] = URL.createObjectURL(blob) },
            error: () => {}
          })
        }
      },
      error: (e) => { this.error = this.reason(e) }
    })
  }

  close() {
    this.selected = null
    this.releasePhotos()
  }

  private releasePhotos() {
    for (const id of Object.keys(this.photoUrls)) {
      URL.revokeObjectURL(this.photoUrls[Number(id)])
    }
    this.photoUrls = {}
  }

  pickFiles(event: any) {
    this.files = Array.from(event.target.files || []).slice(0, 3) as File[]
  }

  canSend(): boolean {
    return !this.busy && this.form.description.trim().length >= 3
  }

  send() {
    if (!this.canSend()) {
      return
    }
    this.busy = true
    this.error = ''
    const body: any = { category: this.form.category, priority: this.form.priority, description: this.form.description.trim() }
    if (this.form.room_number.trim() !== '') {
      body.room_number = Number(this.form.room_number)
    }
    this.client.post<any>(this.url('create'), body).subscribe({
      next: (answer) => {
        const id = answer.request.id
        this.uploadPhotos(id, [...this.files], () => {
          this.busy = false
          this.message = 'Request ' + id + ' was sent to the maintenance team.'
          this.form = { category: 'hardware', priority: 'normal', room_number: '', description: '' }
          this.files = []
          this.showForm = false
          this.load()
        })
      },
      error: (e) => {
        this.busy = false
        this.error = this.reason(e)
      }
    })
  }

  // the photos go one after the other (the request already exists: a photo that fails does not lose it)
  private uploadPhotos(id: number, files: File[], done: () => void) {
    const file = files.shift()
    if (!file) {
      done()
      return
    }
    const data = new FormData()
    data.append('id', String(id))
    data.append('photo', file)
    this.client.post<any>(this.url('photo'), data).subscribe({
      next: () => this.uploadPhotos(id, files, done),
      error: (e) => {
        this.error = 'The request was sent but a photo was not: ' + this.reason(e)
        this.uploadPhotos(id, files, done)
      }
    })
  }

  cancel(request: MaintenanceRequest) {
    if (!confirm('Cancel this maintenance request?')) {
      return
    }
    this.client.post<any>(this.url('cancel'), { id: request.id }).subscribe({
      next: (answer) => {
        this.message = 'Request ' + request.id + ' was cancelled.'
        this.load()
        this.open(answer.request)
      },
      error: (e) => { this.error = this.reason(e) }
    })
  }

  // a line of the history in words
  describe(line: HistoryLine): string {
    switch (line.kind) {
      case 'created': return 'Request sent'
      case 'status': return 'Status: ' + this.statusText(line.from || '') + ' -> ' + this.statusText(line.to || '')
      case 'technician': return 'Technician: ' + (line.to || 'none')
      case 'priority': return 'Priority: ' + line.from + ' -> ' + line.to
      case 'photo': return 'Photo added'
      default: return 'Note'
    }
  }

  private reason(e: any): string {
    const error = e && e.error && e.error.error
    if (typeof error === 'string') {
      return error
    }
    if (error && typeof error === 'object') {
      return Object.keys(error).map(k => error[k]).join(' ')
    }
    return 'The server did not answer.'
  }
}
