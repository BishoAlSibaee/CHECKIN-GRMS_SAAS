import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddCoffeeshopItemComponent } from './add-coffeeshop-item.component';

describe('AddCoffeeshopItemComponent', () => {
  let component: AddCoffeeshopItemComponent;
  let fixture: ComponentFixture<AddCoffeeshopItemComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddCoffeeshopItemComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddCoffeeshopItemComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
