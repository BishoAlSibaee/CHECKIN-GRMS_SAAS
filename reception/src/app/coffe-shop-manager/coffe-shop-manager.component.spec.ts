import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { CoffeShopManagerComponent } from './coffe-shop-manager.component';

describe('CoffeShopManagerComponent', () => {
  let component: CoffeShopManagerComponent;
  let fixture: ComponentFixture<CoffeShopManagerComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ CoffeShopManagerComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(CoffeShopManagerComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
