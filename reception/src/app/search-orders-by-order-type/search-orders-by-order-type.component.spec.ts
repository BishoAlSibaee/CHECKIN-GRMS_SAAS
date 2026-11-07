import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchOrdersByOrderTypeComponent } from './search-orders-by-order-type.component';

describe('SearchOrdersByOrderTypeComponent', () => {
  let component: SearchOrdersByOrderTypeComponent;
  let fixture: ComponentFixture<SearchOrdersByOrderTypeComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchOrdersByOrderTypeComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchOrdersByOrderTypeComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
