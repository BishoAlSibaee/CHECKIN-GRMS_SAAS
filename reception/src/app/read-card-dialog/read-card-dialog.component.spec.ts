import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ReadCardDialogComponent } from './read-card-dialog.component';

describe('ReadCardDialogComponent', () => {
  let component: ReadCardDialogComponent;
  let fixture: ComponentFixture<ReadCardDialogComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ReadCardDialogComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ReadCardDialogComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
