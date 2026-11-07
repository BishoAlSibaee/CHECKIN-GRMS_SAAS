import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { DoorOpensByUserComponent } from './door-opens-by-user.component';

describe('DoorOpensByUserComponent', () => {
  let component: DoorOpensByUserComponent;
  let fixture: ComponentFixture<DoorOpensByUserComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ DoorOpensByUserComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(DoorOpensByUserComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
