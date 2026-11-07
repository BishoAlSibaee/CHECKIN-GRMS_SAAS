import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchOrdersByReservationComponent } from './search-orders-by-reservation.component';

describe('SearchOrdersByReservationComponent', () => {
  let component: SearchOrdersByReservationComponent;
  let fixture: ComponentFixture<SearchOrdersByReservationComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchOrdersByReservationComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchOrdersByReservationComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
