import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchOrdersByBuildingComponent } from './search-orders-by-building.component';

describe('SearchOrdersByBuildingComponent', () => {
  let component: SearchOrdersByBuildingComponent;
  let fixture: ComponentFixture<SearchOrdersByBuildingComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchOrdersByBuildingComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchOrdersByBuildingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
