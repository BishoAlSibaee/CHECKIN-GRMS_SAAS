import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomCurtainComponent } from './room-curtain.component';

describe('RoomCurtainComponent', () => {
  let component: RoomCurtainComponent;
  let fixture: ComponentFixture<RoomCurtainComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomCurtainComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomCurtainComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
