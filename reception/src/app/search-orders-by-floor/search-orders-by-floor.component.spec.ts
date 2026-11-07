import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchOrdersByFloorComponent } from './search-orders-by-floor.component';

describe('SearchOrdersByFloorComponent', () => {
  let component: SearchOrdersByFloorComponent;
  let fixture: ComponentFixture<SearchOrdersByFloorComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchOrdersByFloorComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchOrdersByFloorComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
