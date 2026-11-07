import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SelectSuiteRoomComponent } from './select-suite-room.component';

describe('SelectSuiteRoomComponent', () => {
  let component: SelectSuiteRoomComponent;
  let fixture: ComponentFixture<SelectSuiteRoomComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SelectSuiteRoomComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SelectSuiteRoomComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
