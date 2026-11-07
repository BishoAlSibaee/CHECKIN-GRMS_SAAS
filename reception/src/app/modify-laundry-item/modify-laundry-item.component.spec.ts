import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyLaundryItemComponent } from './modify-laundry-item.component';

describe('ModifyLaundryItemComponent', () => {
  let component: ModifyLaundryItemComponent;
  let fixture: ComponentFixture<ModifyLaundryItemComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ModifyLaundryItemComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ModifyLaundryItemComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
