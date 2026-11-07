import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomDoorComponent } from './room-door.component';

describe('RoomDoorComponent', () => {
  let component: RoomDoorComponent;
  let fixture: ComponentFixture<RoomDoorComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomDoorComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomDoorComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
