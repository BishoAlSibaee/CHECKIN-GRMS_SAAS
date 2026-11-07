import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddCoffeeShopMenuComponent } from './add-coffee-shop-menu.component';

describe('AddCoffeeShopMenuComponent', () => {
  let component: AddCoffeeShopMenuComponent;
  let fixture: ComponentFixture<AddCoffeeShopMenuComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddCoffeeShopMenuComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddCoffeeShopMenuComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
