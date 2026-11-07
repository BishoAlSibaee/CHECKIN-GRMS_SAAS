import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyCoffeeshopMealComponent } from './modify-coffeeshop-meal.component';

describe('ModifyCoffeeshopMealComponent', () => {
  let component: ModifyCoffeeshopMealComponent;
  let fixture: ComponentFixture<ModifyCoffeeshopMealComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ModifyCoffeeshopMealComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ModifyCoffeeshopMealComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
