import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomSosComponent } from './room-sos.component';

describe('RoomSosComponent', () => {
  let component: RoomSosComponent;
  let fixture: ComponentFixture<RoomSosComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomSosComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomSosComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
