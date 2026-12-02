import { Component, ElementRef, Inject, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';

export interface AssistantDevice { key: string; label: string; type: 'switch' | 'curtain' | 'ac' }

interface ChatLine { from: 'guest' | 'assistant' | 'error'; text: string }

const T: any = {
  en: {
    title: 'Assistant', placeholder: 'Ask or request something...', send: 'Send', fresh: 'New chat', close: 'Close',
    hello: 'Hello! I can answer about the hotel, request services for your room and control the lights, curtain and AC.',
    unavailable: 'The assistant is not available right now. Please try again later or use the screens of the app.',
    limit: 'You have reached the limit of messages for today.',
    disabled: 'The assistant is not available in this hotel.',
    failed: 'Something went wrong. Please try again.',
  },
  ar: {
    title: 'المساعد', placeholder: 'اسأل أو اطلب ما تريد...', send: 'إرسال', fresh: 'محادثة جديدة', close: 'إغلاق',
    hello: 'مرحباً! يمكنني الإجابة عن أسئلتك حول الفندق، وطلب خدمات لغرفتك، والتحكم بالإنارة والستارة والمكيف.',
    unavailable: 'المساعد غير متاح الآن. حاول لاحقاً أو استخدم شاشات التطبيق.',
    limit: 'وصلت إلى الحد الأقصى من الرسائل لهذا اليوم.',
    disabled: 'المساعد غير متاح في هذا الفندق.',
    failed: 'حدث خطأ. حاول مرة أخرى.',
  },
};

/**
 * Chat with the assistant of the hotel. The server answers with a text and a list of actions; the room screen
 * (data.execute) does the actions with the Firebase login of the guest, so the rules of the database stay the last guard.
 */
@Component({
  selector: 'app-assistant-dialog',
  standalone: true,
  imports: [CommonModule, FormsModule, MatDialogModule],
  templateUrl: './assistant-dialog.component.html',
  styleUrls: ['./assistant-dialog.component.css'],
})
export class AssistantDialogComponent {
  @ViewChild('scroller') scroller?: ElementRef<HTMLDivElement>;

  lines: ChatLine[] = [];
  text = '';
  busy = false;
  private startNew = false;

  constructor(
    private client: HttpClient,
    private ref: MatDialogRef<AssistantDialogComponent>,
    @Inject(MAT_DIALOG_DATA) public data: { devices: AssistantDevice[]; execute: (action: any) => void },
  ) {
    this.lines.push({ from: 'assistant', text: this.t('hello') });
  }

  get rtl() { return AppComponent.language == 'ar'; }

  t(key: string): string {
    return (T[AppComponent.language] || T['en'])[key];
  }

  close() { this.ref.close(); }

  newChat() {
    this.startNew = true;
    this.lines = [{ from: 'assistant', text: this.t('hello') }];
  }

  send() {
    const message = this.text.trim();
    if (!message || this.busy) { return; }
    this.text = '';
    this.lines.push({ from: 'guest', text: message });
    this.busy = true;
    this.scrollDown();
    const body = { message, devices: this.data.devices, new_conversation: this.startNew ? 1 : 0 };
    this.client.post<any>(AppComponent.apiUrlReservation + 'guestAssistant', body).subscribe({
      next: (r) => {
        this.busy = false;
        this.startNew = false;
        for (const a of r.actions || []) {
          try { this.data.execute(a); } catch (e) { console.error('assistant action failed', a, e); }
        }
        if (r.reply) { this.lines.push({ from: 'assistant', text: r.reply }); }
        this.scrollDown();
      },
      error: (e) => {
        this.busy = false;
        const code = e?.error?.code;
        const key = code == 'disabled' || code == 'limit' || code == 'unavailable' ? code : 'failed';
        this.lines.push({ from: 'error', text: this.t(key) });
        this.scrollDown();
      },
    });
  }

  private scrollDown() {
    setTimeout(() => { const el = this.scroller?.nativeElement; if (el) { el.scrollTop = el.scrollHeight; } }, 30);
  }
}
