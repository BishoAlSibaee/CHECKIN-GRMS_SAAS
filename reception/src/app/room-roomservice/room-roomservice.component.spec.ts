import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomRoomserviceComponent } from './room-roomservice.component';

describe('RoomRoomserviceComponent', () => {
  let component: RoomRoomserviceComponent;
  let fixture: ComponentFixture<RoomRoomserviceComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomRoomserviceComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomRoomserviceComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
