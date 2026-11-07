import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyRoomTypeDialogComponent } from './modify-room-type-dialog.component';

describe('ModifyRoomTypeDialogComponent', () => {
  let component: ModifyRoomTypeDialogComponent;
  let fixture: ComponentFixture<ModifyRoomTypeDialogComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ModifyRoomTypeDialogComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ModifyRoomTypeDialogComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
