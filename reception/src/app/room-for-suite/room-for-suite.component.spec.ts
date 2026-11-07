import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomForSuiteComponent } from './room-for-suite.component';

describe('RoomForSuiteComponent', () => {
  let component: RoomForSuiteComponent;
  let fixture: ComponentFixture<RoomForSuiteComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomForSuiteComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomForSuiteComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
