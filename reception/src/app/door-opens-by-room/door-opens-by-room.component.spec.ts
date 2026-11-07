import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { DoorOpensByRoomComponent } from './door-opens-by-room.component';

describe('DoorOpensByRoomComponent', () => {
  let component: DoorOpensByRoomComponent;
  let fixture: ComponentFixture<DoorOpensByRoomComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ DoorOpensByRoomComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(DoorOpensByRoomComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
